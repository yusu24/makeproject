<script setup lang="ts">
import { computed } from 'vue';
import { X } from 'lucide-vue-next';
import { borderRadius, spacing } from '../styles/design-tokens';

interface Props {
  show: boolean;
  title?: string;
  size?: 'sm' | 'md' | 'lg' | 'xl' | 'full';
  closable?: boolean;
  closeOnBackdrop?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  size: 'md',
  closable: true,
  closeOnBackdrop: true,
});

const emit = defineEmits<{
  close: [];
  confirm: [];
}>();

const modalSizeClasses = computed(() => {
  const sizes = {
    sm: 'max-w-sm',
    md: 'max-w-md',
    lg: 'max-w-lg',
    xl: 'max-w-2xl',
    full: 'max-w-full mx-4',
  };
  return sizes[props.size];
});

const handleBackdropClick = () => {
  if (props.closeOnBackdrop && props.closable) {
    emit('close');
  }
};

const handleClose = () => {
  if (props.closable) {
    emit('close');
  }
};
</script>

<template>
  <Teleport to="body">
    <Transition name="modal">
      <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        @click.self="handleBackdropClick"
      >
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>

        <!-- Modal Content -->
        <div
          :class="['relative bg-white w-full shadow-2xl', modalSizeClasses]"
          :style="{
            borderRadius: borderRadius['2xl'],
            padding: spacing.xl,
          }"
        >
          <!-- Header -->
          <div v-if="title || closable" class="flex items-center justify-between mb-6">
            <h3 v-if="title" class="text-xl font-bold text-slate-800">{{ title }}</h3>
            <button
              v-if="closable"
              @click="handleClose"
              class="p-2 hover:bg-slate-100 rounded-full transition-colors"
              :class="{ 'ml-auto': !title }"
            >
              <X :size="20" class="text-slate-400" />
            </button>
          </div>

          <!-- Body -->
          <div class="modal-body">
            <slot></slot>
          </div>

          <!-- Footer (optional) -->
          <div v-if="$slots.footer" class="mt-6 pt-6 border-t border-slate-100">
            <slot name="footer"></slot>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.3s ease;
}

.modal-enter-active .relative,
.modal-leave-active .relative {
  transition: transform 0.3s ease, opacity 0.3s ease;
}

.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}

.modal-enter-from .relative,
.modal-leave-to .relative {
  transform: scale(0.95);
  opacity: 0;
}
</style>
