<?php

namespace App\Http\Requests;

use App\Enums\ProductCondition;
use App\Models\ProcessedOperation;
use App\Models\Product;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function rules(): array
    {
        $isNew = $this->isMethod('post');

        return [
            'operation_key' => [Rule::requiredIf($isNew), 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'memory' => ['nullable', 'string', 'max:50'],
            'condition' => ['required', Rule::enum(ProductCondition::class)],
            'related_ids' => ['array', 'max:50'],
            'related_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('products', 'id')->withoutTrashed(),
                Rule::notIn([$this->route('product')?->id]),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:64',
                $this->uniqueBarcode(),
            ],
            'purchase_price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'sale_price' => ['required', 'integer', 'min:0', 'max:100000000'],

            // Остаток вводят только для нового товара, потом его меняют документы.
            'stock' => [Rule::excludeIf(! $isNew), 'required', 'integer', 'min:0', 'max:1000000'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * При повторной отправке той же формы товар с этим штрихкодом уже есть.
     * Такой повтор разберёт OperationGuard, поэтому здесь его пропускаем.
     */
    private function uniqueBarcode(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $isRepeated = $this->isMethod('post')
                && ProcessedOperation::whereKey($this->input('operation_key'))->exists();

            if ($isRepeated) {
                return;
            }

            $sameProduct = Product::query()
                ->where('barcode', $value)
                ->whereKeyNot($this->route('product')?->id)
                ->first();

            if ($sameProduct) {
                $fail("Такой штрихкод уже есть у товара «{$sameProduct->name}».");
            }
        };
    }
}
