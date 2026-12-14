<template>
  <div class="main-content-container overflow-hidden">
    <PageTitle pageTitle="Kategori Produk" subTitle="Produk" />

    <KategoriList />
  </div>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import PageTitle from "@/components/Common/PageTitle.vue";
import KategoriList from "@/components/Pages/Produk/KategoriList/index.vue";

export default defineComponent({
  name: "KategoriProdukPage",
  components: {
    PageTitle,
    KategoriList,
  },
});
</script>
