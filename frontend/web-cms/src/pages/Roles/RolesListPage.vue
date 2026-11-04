<template>
  <div class="main-content-container overflow-hidden">
    <PageTitle pageTitle="Daftar Roles" subTitle="Roles" />

    <RolesList />
  </div>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import PageTitle from "@/components/Common/PageTitle.vue";
import RolesList from "@/components/Pages/Roles/RolesList/index.vue";

export default defineComponent({
  name: "RolesListPage",
  components: {
    PageTitle,
    RolesList,
  },
});
</script>
