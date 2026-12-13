<template>
  <div class="main-content-container overflow-hidden">
    <PageTitle pageTitle="Tambah Jenis Referensi" subTitle="Jenis Referensi" />

    <AddJenisReferensiForm />
  </div>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import PageTitle from "@/components/Common/PageTitle.vue";
import AddJenisReferensiForm from "@/components/Pages/Referensi/AddJenisReferensi/index.vue";

export default defineComponent({
  name: "AddJenisReferensiPage",
  components: {
    PageTitle,
    AddJenisReferensiForm,
  },
});
</script>
