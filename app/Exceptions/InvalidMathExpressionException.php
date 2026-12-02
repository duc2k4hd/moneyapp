<?php

declare(strict_types=1);

namespace App\Exceptions;

use InvalidArgumentException;

/**
 * Ngoại lệ ném ra khi biểu thức tính nhanh nhập liệu không hợp lệ hoặc không an toàn.
 */
class InvalidMathExpressionException extends InvalidArgumentException {}
