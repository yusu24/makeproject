<script setup lang="ts">
import { computed } from 'vue';
import { spacing, borderRadius, shadows, type Spacing, type BorderRadius, type Shadow } from '../styles/design-tokens';

interface Props {
  padding?: Spacing;
  rounded?: BorderRadius;
  shadow?: Shadow;
  bordered?: boolean;
  hoverable?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  padding: 'lg',
  rounded: 'xl',
  shadow: 'sm',
  bordered: true,
  hoverable: false,
});

const cardClasses = computed(() => {
  const classes = ['app-card', 'bg-white'];
  
  if (props.bordered) {
    classes.push('border', 'border-slate-200');
  }
  
  if (props.hoverable) {
    classes.push('hover:shadow-md', 'transition-shadow', 'duration-300');
  }
  
  return classes.join(' ');
});

const cardStyles = computed(() => ({
  padding: spacing[props.padding],
  borderRadius: borderRadius[props.rounded],
  boxShadow: shadows[props.shadow],
}));
</script>

<template>
  <div :class="cardClasses" :style="cardStyles">
    <slot></slot>
  </div>
</template>

<style scoped>
.app-card {
  display: block;
}
</style>
