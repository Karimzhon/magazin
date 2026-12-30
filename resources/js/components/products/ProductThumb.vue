<template>
    <span class="thumb">
        <img v-if="product.photo_url" :src="product.photo_url" alt="" loading="lazy">
        <Smartphone v-else :size="22" aria-hidden="true" />
    </span>
</template>

<script>
import { Smartphone } from '@lucide/vue';

export default {
    name: 'ProductThumb',

    components: {
        Smartphone,
    },

    props: {
        product: {
            type: Object,
            required: true,
        },
    },
};
</script>

<style lang="scss" scoped>
.thumb {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 48px;
    height: 48px;
    overflow: hidden;
    border-radius: var(--radius-small);
    background: var(--color-soft);
    color: #a3abba;

    img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
}
</style>
