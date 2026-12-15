import type { ComputedRef, InjectionKey } from 'vue';

export const DATA_TABLE_NUMBER_START: InjectionKey<ComputedRef<number>> = Symbol('dataTableNumberStart');
