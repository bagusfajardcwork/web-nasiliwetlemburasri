<template>
  <div class="main-content-container overflow-hidden">
    <PageTitle pageTitle="Tambah Referensi" subTitle="Referensi" />

    <AddReferensiForm />
  </div>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import PageTitle from "@/components/Common/PageTitle.vue";
import AddReferensiForm from "@/components/Pages/Referensi/AddReferensi/index.vue";

export default defineComponent({
  name: "AddReferensiPage",
  components: {
    PageTitle,
    AddReferensiForm,
  },
});
</script>
