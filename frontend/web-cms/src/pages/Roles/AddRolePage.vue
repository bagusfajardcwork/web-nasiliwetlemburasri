<template>
  <div class="main-content-container overflow-hidden">
    <PageTitle pageTitle="Tambah Roles" subTitle="Roles" />

    <AddRole />
  </div>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import PageTitle from "@/components/Common/PageTitle.vue";
import AddRole from "@/components/Pages/Roles/AddRole/index.vue";

export default defineComponent({
  name: "AddRolePage",
  components: {
    PageTitle,
    AddRole,
  },
});
</script>
