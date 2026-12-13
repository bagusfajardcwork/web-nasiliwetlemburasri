<template>
  <div class="main-content-container overflow-hidden">
    <PageTitle pageTitle="Daftar Permissions" subTitle="Permissions" />

    <PermissionList />
  </div>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import PageTitle from "@/components/Common/PageTitle.vue";
import PermissionList from "@/components/Pages/Permission/PermissionList/index.vue";

export default defineComponent({
  name: "PermissionListPage",
  components: {
    PageTitle,
    PermissionList,
  },
});
</script>
