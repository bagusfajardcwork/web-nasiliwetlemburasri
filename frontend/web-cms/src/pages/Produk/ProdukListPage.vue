<template>
  <div class="main-content-container overflow-hidden">
    <PageTitle pageTitle="Daftar Produk" subTitle="Produk" />

    <ProdukList />
  </div>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import PageTitle from "@/components/Common/PageTitle.vue";
import ProdukList from "@/components/Pages/Produk/ProdukList/index.vue";

export default defineComponent({
  name: "ProdukListPage",
  components: {
    PageTitle,
    ProdukList,
  },
});
</script>
