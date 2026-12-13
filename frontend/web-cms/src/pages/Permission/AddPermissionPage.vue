<template>
  <div class="main-content-container overflow-hidden">
    <PageTitle pageTitle="Tambah Permission" subTitle="Permission" />

    <AddPermissionForm />
  </div>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import PageTitle from "@/components/Common/PageTitle.vue";
import AddPermissionForm from "@/components/Pages/Permission/AddPermission/index.vue";

export default defineComponent({
  name: "AddPermissionPage",
  components: {
    PageTitle,
    AddPermissionForm,
  },
});
</script>
