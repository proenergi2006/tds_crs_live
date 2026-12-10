export const QUOTATION_VERIFICATION_INDEX = {
  title: "Daftar Verifikasi Penawaran",
  description: "Pantau proses penawaran dan putuskan yang menunggu keputusan Anda.",
  endpoint: "/quotation-verifications",
  detailRouteName: "verification.quotations.show",
};

export const QUOTATION_VERIFICATION_DETAIL = {
  title: "Verifikasi Penawaran",
  fetchEndpoint: "/quotations",
  verifyEndpoint: (id: number) => `/quotation-verifications/${id}/approve`,
  rejectEndpoint: (id: number) => `/quotation-verifications/${id}/reject`,
};
