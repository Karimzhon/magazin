<?php

namespace App\Services;

use App\Models\ProcessedOperation;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Защита от двойного проведения.
 *
 * Каждая форма присылает уникальный номер операции. Если кнопку нажали дважды
 * или запрос повторился из-за связи, вернётся уже созданная запись.
 */
class OperationGuard
{
    /**
     * @param  class-string<Model>  $resultClass
     */
    public function run(array $data, string $resultClass, Closure $callback): Model
    {
        $key = $data['operation_key'];
        $hash = $this->hash($data, $resultClass);

        return DB::transaction(function () use ($key, $hash, $resultClass, $callback) {
            // Запись идёт первой: одновременный запрос дождётся конца этой транзакции.
            $insertedCount = ProcessedOperation::insertOrIgnore([
                'key' => $key,
                'request_hash' => $hash,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $processed = ProcessedOperation::findOrFail($key);

            if ($insertedCount === 0) {
                return $this->findResult($processed, $hash, $resultClass);
            }

            $result = $callback();

            $processed->update([
                'result_id' => $result->getKey(),
            ]);

            return $result;
        });
    }

    private function findResult(ProcessedOperation $processed, string $hash, string $resultClass): Model
    {
        if ($processed->request_hash !== $hash) {
            throw ValidationException::withMessages([
                'operation_key' => 'Эта операция уже проведена. Проверьте историю и начните новую.',
            ]);
        }

        return $resultClass::findOrFail($processed->result_id);
    }

    private function hash(array $data, string $resultClass): string
    {
        unset($data['operation_key']);

        return hash('sha256', $resultClass.json_encode($data));
    }
}
