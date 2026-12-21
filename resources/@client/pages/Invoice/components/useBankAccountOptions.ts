import { ref } from "vue";

import type { SelectOption } from "@/components/SystemDesign/Form/selectOption";
import { http } from "@/utils/resourceApi";
import type { CompanyBankAccount } from "../types";

const BRAND_LABELS: Record<CompanyBankAccount["brand"], string> = { tds: "TDS", proenergi: "Proenergi" };

export function useBankAccountOptions() {
  const options = ref<SelectOption<string>[]>([]);

  async function fetchOptions() {
    try {
      const response = await http.get("/company-bank-accounts");
      const accounts: CompanyBankAccount[] = response.data.data;

      options.value = accounts.map((account) => ({
        value: account.code,
        label: account.label,
        description: BRAND_LABELS[account.brand],
      }));
    } catch {
      options.value = [];
    }
  }

  return { options, fetchOptions };
}
