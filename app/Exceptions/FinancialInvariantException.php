<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Ngoại lệ ném ra khi vi phạm bất biến toán học hoặc quy tắc toàn vẹn tài chính.
 */
class FinancialInvariantException extends RuntimeException {}
