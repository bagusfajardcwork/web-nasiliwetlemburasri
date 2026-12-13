<template>
  <div class="main-content-container overflow-hidden">
    <PageTitle pageTitle="Daftar Modul" subTitle="Modul" />

    <ModulList />
  </div>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import PageTitle from "@/components/Common/PageTitle.vue";
import ModulList from "@/components/Pages/Modul/ModulList/index.vue";

export default defineComponent({
  name: "ModulListPage",
  components: {
    PageTitle,
    ModulList,
  },
});
</script>
