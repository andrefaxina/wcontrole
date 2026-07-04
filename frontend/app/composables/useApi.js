export function useApi() {
  const { $axios, $axiosService, $axiosReports, $axiosAlternative, $axiosNative } = useNuxtApp()
  return { $axios, $axiosService, $axiosReports, $axiosAlternative, $axiosNative }
}
