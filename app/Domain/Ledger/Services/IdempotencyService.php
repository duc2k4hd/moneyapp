<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Services;

use App\Exceptions\DuplicateIdempotencyException;
use App\Models\IdempotencyKey;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Bảo đảm thao tác ghi nhận không bị lặp lại khi người dùng nhấn Lưu nhiều lần hoặc retry mạng.
 */
final class IdempotencyService
{
    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return array{replayed: bool, result: mixed}
     */
    public function execute(int $userId, string $scope, string $rawKey, callable $callback): array
    {
        $keyHash = hash('sha256', $rawKey);

        try {
            $record = IdempotencyKey::create([
                'user_id' => $userId,
                'scope' => $scope,
                'key_hash' => $keyHash,
                'status' => 'processing',
                'expires_at' => now('UTC')->addHours(24),
            ]);
        } catch (QueryException) {
            // Đã tồn tại khóa -> kiểm tra trạng thái
            $existing = IdempotencyKey::query()
                ->where('user_id', $userId)
                ->where('scope', $scope)
                ->where('key_hash', $keyHash)
                ->first();

            if ($existing !== null && $existing->status === 'completed') {
                return [
                    'replayed' => true,
                    'result' => $existing->response_payload,
                ];
            }

            throw new DuplicateIdempotencyException('Yêu cầu này đang được xử lý hoặc đã bị trùng lặp.');
        }

        try {
            $result = DB::transaction(fn () => $callback());

            $record->forceFill([
                'status' => 'completed',
                'response_payload' => is_array($result) ? $result : ['id' => $result?->id ?? null],
            ])->save();

            return [
                'replayed' => false,
                'result' => $result,
            ];
        } catch (\Throwable $e) {
            $record->delete();
            throw $e;
        }
    }
}
