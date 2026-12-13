<template>
  <div class="main-content-container overflow-hidden">
    <PageTitle pageTitle="Tambah Modul" subTitle="Modul" />

    <AddModulForm />
  </div>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import PageTitle from "@/components/Common/PageTitle.vue";
import AddModulForm from "@/components/Pages/Modul/AddModul/index.vue";

export default defineComponent({
  name: "AddModulPage",
  components: {
    PageTitle,
    AddModulForm,
  },
});
</script>
