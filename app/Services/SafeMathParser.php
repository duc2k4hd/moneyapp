<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\InvalidMathExpressionException;

/**
 * Bộ phân tích và tính toán biểu thức số học nhập nhanh an toàn (thuật toán Shunting-yard + bcmath).
 * Tuyệt đối không sử dụng eval().
 */
final class SafeMathParser
{
    private const int MAX_LENGTH = 120;

    private const int BC_SCALE = 8;

    /**
     * Đánh giá biểu thức đơn giản như "35.000 + 20.000", "150.000 × 2", "500.000 − 50.000"
     * và trả về kết quả nguyên làm tròn HALF_UP theo đơn vị VND.
     */
    public static function evaluateToMinor(string $expression): int
    {
        $normalized = self::normalizeExpression($expression);
        $tokens = self::tokenize($normalized);
        $rpn = self::toReversePolishNotation($tokens);
        $resultDecimal = self::evaluateRpn($rpn);

        return MoneyMath::roundHalfUp($resultDecimal);
    }

    private static function normalizeExpression(string $expression): string
    {
        $trimmed = trim($expression);

        if ($trimmed === '') {
            throw new InvalidMathExpressionException('Biểu thức tính toán không được để trống.');
        }

        if (strlen($trimmed) > self::MAX_LENGTH) {
            throw new InvalidMathExpressionException('Biểu thức vượt quá độ dài tối đa cho phép.');
        }

        // Chuẩn hóa ký tự toán học Unicode phổ biến trên bàn phím tiếng Việt/mobile
        $normalized = str_replace(
            ['×', '÷', '−', '–', ' ', "\u{00A0}", '₫'],
            ['*', '/', '-', '-', '', '', ''],
            $trimmed
        );

        // Chặn tuyệt đối bất kỳ ký tự chữ cái, biến, dấu nháy, dấu chấm phẩy...
        if (! preg_match('/^[\d.+\-*\/()]+$/', $normalized)) {
            throw new InvalidMathExpressionException('Biểu thức chứa ký tự không hợp lệ.');
        }

        return $normalized;
    }

    /**
     * @return list<string>
     */
    private static function tokenize(string $expr): array
    {
        $tokens = [];
        $length = strlen($expr);
        $i = 0;

        while ($i < $length) {
            $ch = $expr[$i];

            if (ctype_digit($ch) || $ch === '.') {
                $buffer = '';
                while ($i < $length && (ctype_digit($expr[$i]) || $expr[$i] === '.')) {
                    $buffer .= $expr[$i];
                    $i++;
                }

                $tokens[] = self::parseNumberToken($buffer);

                continue;
            }

            if ($ch === '-' && ($tokens === [] || in_array(end($tokens), ['+', '-', '*', '/', '('], true))) {
                // Dấu trừ một ngôi (unary minus) đứng đầu biểu thức hoặc sau toán tử/mở ngoặc
                $tokens[] = '0';
                $tokens[] = '-';
                $i++;

                continue;
            }

            if (in_array($ch, ['+', '-', '*', '/', '(', ')'], true)) {
                $tokens[] = $ch;
                $i++;

                continue;
            }

            throw new InvalidMathExpressionException("Token không hợp lệ tại vị trí {$i}.");
        }

        return $tokens;
    }

    private static function parseNumberToken(string $rawNumber): string
    {
        if (str_contains($rawNumber, '.')) {
            // Chấp nhận dấu chấm phân cách hàng nghìn chuẩn (VD: 35.000, 1.500.000)
            if (! preg_match('/^\d{1,3}(\.\d{3})+$/', $rawNumber)) {
                throw new InvalidMathExpressionException("Số hạng không hợp lệ trong biểu thức: {$rawNumber}");
            }

            return str_replace('.', '', $rawNumber);
        }

        if (! ctype_digit($rawNumber)) {
            throw new InvalidMathExpressionException("Số hạng không hợp lệ: {$rawNumber}");
        }

        return $rawNumber;
    }

    /**
     * @param  list<string>  $tokens
     * @return list<string>
     */
    private static function toReversePolishNotation(array $tokens): array
    {
        $output = [];
        $operators = [];
        $precedence = ['+' => 1, '-' => 1, '*' => 2, '/' => 2];

        foreach ($tokens as $token) {
            if (ctype_digit($token)) {
                $output[] = $token;

                continue;
            }

            if ($token === '(') {
                $operators[] = $token;

                continue;
            }

            if ($token === ')') {
                $foundOpen = false;
                while ($operators !== []) {
                    $top = array_pop($operators);
                    if ($top === '(') {
                        $foundOpen = true;
                        break;
                    }
                    $output[] = $top;
                }

                if (! $foundOpen) {
                    throw new InvalidMathExpressionException('Dấu ngoặc đóng không khớp.');
                }

                continue;
            }

            if (isset($precedence[$token])) {
                while ($operators !== []) {
                    $top = end($operators);
                    if ($top === '(' || ! isset($precedence[$top]) || $precedence[$top] < $precedence[$token]) {
                        break;
                    }
                    $output[] = array_pop($operators);
                }
                $operators[] = $token;

                continue;
            }

            throw new InvalidMathExpressionException("Toán tử không được hỗ trợ: {$token}");
        }

        while ($operators !== []) {
            $top = array_pop($operators);
            if ($top === '(') {
                throw new InvalidMathExpressionException('Dấu ngoặc mở chưa được đóng.');
            }
            $output[] = $top;
        }

        return $output;
    }

    /**
     * @param  list<string>  $rpn
     */
    private static function evaluateRpn(array $rpn): string
    {
        $stack = [];

        foreach ($rpn as $token) {
            if (ctype_digit($token)) {
                $stack[] = $token;

                continue;
            }

            if (count($stack) < 2) {
                throw new InvalidMathExpressionException('Cú pháp biểu thức không hợp lệ.');
            }

            $right = array_pop($stack);
            $left = array_pop($stack);

            $stack[] = match ($token) {
                '+' => bcadd($left, $right, self::BC_SCALE),
                '-' => bcsub($left, $right, self::BC_SCALE),
                '*' => bcmul($left, $right, self::BC_SCALE),
                '/' => self::safeDivide($left, $right),
                default => throw new InvalidMathExpressionException("Toán tử không hợp lệ: {$token}"),
            };
        }

        if (count($stack) !== 1) {
            throw new InvalidMathExpressionException('Biểu thức không hoàn chỉnh.');
        }

        return $stack[0];
    }

    private static function safeDivide(string $left, string $right): string
    {
        if (bccomp($right, '0', self::BC_SCALE) === 0) {
            throw new InvalidMathExpressionException('Không thể chia cho 0.');
        }

        return bcdiv($left, $right, self::BC_SCALE);
    }
}
