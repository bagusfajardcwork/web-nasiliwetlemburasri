<template>
  <div class="main-content-container overflow-hidden">
    <PageTitle pageTitle="Daftar Referensi" subTitle="Referensi" />

    <ReferensiList />
  </div>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import PageTitle from "@/components/Common/PageTitle.vue";
import ReferensiList from "@/components/Pages/Referensi/ReferensiList/index.vue";

export default defineComponent({
  name: "ReferensiListPage",
  components: {
    PageTitle,
    ReferensiList,
  },
});
</script>
