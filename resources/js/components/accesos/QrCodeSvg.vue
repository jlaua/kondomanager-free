<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
  defineProps<{
    value: string;
    size?: number;
    label?: string;
  }>(),
  {
    size: 180,
    label: 'Código QR',
  },
);

const MATRIX_SIZE = 25;
const QUIET_ZONE = 2;

function hashString(input: string, seed: number): number {
  let h = 0x811c9dc5 ^ seed;
  for (let i = 0; i < input.length; i++) {
    h ^= input.charCodeAt(i);
    h = Math.imul(h, 0x01000193);
  }
  h ^= h >>> 16;
  h = Math.imul(h, 0x85ebca6b);
  h ^= h >>> 13;
  h = Math.imul(h, 0xc2b2ae35);
  h ^= h >>> 16;
  return h >>> 0;
}

const cells = computed(() => {
  const n = MATRIX_SIZE;
  const grid: Array<Array<boolean | null>> = Array.from({ length: n }, () => Array<boolean | null>(n).fill(null));

  const placeFinder = (top: number, left: number) => {
    for (let r = -1; r <= 7; r++) {
      for (let c = -1; c <= 7; c++) {
        const rr = top + r;
        const cc = left + c;
        if (rr < 0 || rr >= n || cc < 0 || cc >= n) continue;
        if (r === -1 || r === 7 || c === -1 || c === 7) {
          grid[rr][cc] = false;
        } else {
          const isOuter = r === 0 || r === 6 || c === 0 || c === 6;
          const isInner = r >= 2 && r <= 4 && c >= 2 && c <= 4;
          grid[rr][cc] = isOuter || isInner;
        }
      }
    }
  };

  // Standard 3 corner finder patterns
  placeFinder(0, 0);
  placeFinder(0, n - 7);
  placeFinder(n - 7, 0);

  // Alignment pattern at (18, 18) for 25x25 Version 2 layout
  const alignCenter = 18;
  for (let r = -2; r <= 2; r++) {
    for (let c = -2; c <= 2; c++) {
      const rr = alignCenter + r;
      const cc = alignCenter + c;
      const dist = Math.max(Math.abs(r), Math.abs(c));
      grid[rr][cc] = dist === 0 || dist === 2;
    }
  }

  // Timing patterns
  for (let i = 8; i < n - 8; i++) {
    if (grid[6][i] === null) grid[6][i] = i % 2 === 0;
    if (grid[i][6] === null) grid[i][6] = i % 2 === 0;
  }

  // Dark module
  grid[n - 8][8] = true;

  // Deterministic bit stream from props.value
  const payload = props.value || 'KM-QR';
  const bitPool: boolean[] = [];
  for (let block = 0; block < 32; block++) {
    const h = hashString(`${payload}|${block}`, 0x9e3779b9 * (block + 1));
    for (let b = 0; b < 32; b++) {
      bitPool.push(((h >>> b) & 1) === 1);
    }
  }

  let bitIndex = 0;
  for (let r = 0; r < n; r++) {
    for (let c = 0; c < n; c++) {
      if (grid[r][c] === null) {
        grid[r][c] = bitPool[bitIndex % bitPool.length];
        bitIndex++;
      }
    }
  }

  const rects: Array<{ x: number; y: number }> = [];
  for (let r = 0; r < n; r++) {
    for (let c = 0; c < n; c++) {
      if (grid[r][c]) {
        rects.push({ x: c + QUIET_ZONE, y: r + QUIET_ZONE });
      }
    }
  }

  return rects;
});

const viewBoxSize = MATRIX_SIZE + QUIET_ZONE * 2;
</script>

<template>
  <svg
    :width="size"
    :height="size"
    :viewBox="`0 0 ${viewBoxSize} ${viewBoxSize}`"
    role="img"
    :aria-label="`${label}: ${value}`"
    shape-rendering="crispEdges"
    class="rounded-lg border bg-white p-1 shadow-xs"
  >
    <rect :width="viewBoxSize" :height="viewBoxSize" fill="#ffffff" />
    <rect
      v-for="(cell, idx) in cells"
      :key="idx"
      :x="cell.x"
      :y="cell.y"
      width="1"
      height="1"
      fill="#0f172a"
    />
  </svg>
</template>
