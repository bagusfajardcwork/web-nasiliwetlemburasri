<template>
  <div class="main-content-container overflow-hidden">
    <PageTitle :pageTitle="pageTitle" subTitle="Produk" />

    <ProdukForm />
  </div>
</template>

<script lang="ts">
import { computed, defineComponent } from "vue";
import { useRoute } from "vue-router";
import PageTitle from "@/components/Common/PageTitle.vue";
import ProdukForm from "@/components/Pages/Produk/ProdukForm/index.vue";

export default defineComponent({
  name: "ProdukFormPage",
  components: {
    PageTitle,
    ProdukForm,
  },
  setup() {
    const route = useRoute();

    const pageTitle = computed(() =>
      route.params.id ? "Ubah Produk" : "Tambah Produk",
    );

    return { pageTitle };
  },
});
</script>
