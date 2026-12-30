<template>
    <div class="related">
        <p class="related-label">Связанные товары</p>
        <ul v-if="modelValue.length > 0" class="related-list">
            <li v-for="product in modelValue" :key="product.id" class="related-item">
                <ProductThumb :product="product" />
                <span class="related-name">{{ product.name }}</span>
                <button
                    type="button"
                    class="icon-button"
                    :aria-label="`Убрать связь: ${product.name}`"
                    @click="remove(product)"
                >
                    <X :size="20" />
                </button>
            </li>
        </ul>
        <ProductSelect
            placeholder="Найдите товар, который берут вместе с этим"
            :excluded-ids="excludedIds"
            @select="add"
        />
    </div>
</template>

<script>
import { X } from '@lucide/vue';
import ProductSelect from './ProductSelect.vue';
import ProductThumb from './ProductThumb.vue';

export default {
    name: 'RelatedProductsInput',

    components: {
        ProductSelect,
        ProductThumb,
        X,
    },

    props: {
        modelValue: {
            type: Array,
            required: true,
        },

        // Сам товар: его нельзя связать с самим собой.
        productId: {
            type: Number,
            default: null,
        },
    },

    emits: ['update:modelValue'],

    computed: {
        excludedIds() {
            return [this.productId, ...this.modelValue.map((product) => product.id)];
        },
    },

    methods: {
        add(product) {
            this.$emit('update:modelValue', [...this.modelValue, product]);
        },

        remove(product) {
            this.$emit('update:modelValue', this.modelValue.filter((item) => item.id !== product.id));
        },
    },
};
</script>

<style lang="scss" scoped>
.related {
    display: grid;
    gap: 8px;
}

.related-label {
    font-weight: 500;
}

.related-list {
    display: grid;
    gap: 4px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.related-item {
    display: flex;
    align-items: center;
    gap: 12px;
}

.related-name {
    flex: 1;
    min-width: 0;
}
</style>
