import "vue";

// Helper path area staf dipasang sebagai globalProperties di app.ts agar bisa
// dipakai langsung di template komponen (mis. :href="stafPath('/peminjaman')").
declare module "vue" {
    interface ComponentCustomProperties {
        stafPath: (path: string) => string;
    }
}
