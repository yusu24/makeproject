<script setup lang="ts">
import { BarChart3, Download, TrendingUp, PieChart } from 'lucide-vue-next';
</script>

<template>
  <div class="space-y-8 pb-12 animate-in text-roboto">
    <!-- Header Section -->
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 bg-[#b66dff] rounded-lg flex items-center justify-center text-white shadow-md">
            <BarChart3 :size="20" />
        </div>
        <div>
            <h2 class="text-xl font-bold text-gray-800">Category analytics</h2>
        </div>
        <div class="ml-auto">
            <button class="btn-purple">
                <Download :size="18" />
                Generate report
            </button>
        </div>
    </div>

    <!-- Analytics Charts Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
      <!-- Revenue Chart Placeholder -->
      <div class="purple-card p-8 group">
        <div class="flex items-center justify-between mb-8">
            <h4 class="text-base font-bold text-gray-700">Revenue per category</h4>
            <div class="p-2 bg-purple-50 rounded-lg text-[#b66dff]">
                <TrendingUp :size="16" />
            </div>
        </div>
        <div class="h-[350px] flex flex-col items-center justify-center bg-gray-50/50 border border-dashed border-gray-200 rounded-xl group-hover:border-[#b66dff]/30 transition-colors duration-300">
            <BarChart3 :size="48" class="text-gray-200 mb-4" />
            <p class="text-[10px] font-bold text-gray-400 tracking-widest px-10 text-center">Revenue distribution chart visualization module</p>
        </div>
      </div>

      <!-- Growth Chart Placeholder -->
      <div class="purple-card p-8 group">
        <div class="flex items-center justify-between mb-8">
            <h4 class="text-base font-bold text-gray-700">Growth per category</h4>
            <div class="p-2 bg-blue-50 rounded-lg text-blue-500">
                <PieChart :size="16" />
            </div>
        </div>
        <div class="h-[350px] flex flex-col items-center justify-center bg-gray-50/50 border border-dashed border-gray-200 rounded-xl group-hover:border-blue-400/30 transition-colors duration-300">
            <PieChart :size="48" class="text-gray-200 mb-4" />
            <p class="text-[10px] font-bold text-gray-400 tracking-widest px-10 text-center">Category penetration and growth chart visualization module</p>
        </div>
      </div>
    </div>
  </div>
</template>
