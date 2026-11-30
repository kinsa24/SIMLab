import DashboardIcon from "./DashboardIcon.vue";
import DatabaseIcon from "./DatabaseIcon.vue";
import BoxIcon from "./BoxIcon.vue";
import ClipboardIcon from "./ClipboardIcon.vue";
import ListIcon from "./ListIcon.vue";
import UserIcon from "./UserIcon.vue";
import ArrowRightIcon from "./ArrowRightIcon.vue";
import ArrowLeftIcon from "./ArrowLeftIcon.vue";
import InboxIcon from "./InboxIcon.vue";
import FaqIcon from "./FaqIcon.vue";
import InventarisIcon from "./InventarisIcon.vue";
import ShoppingCartIcon from "./ShoppingCartIcon.vue";

export const icons = {
    DashboardIcon,
    DatabaseIcon,
    BoxIcon,
    ClipboardIcon,
    ListIcon,
    UserIcon,
    ArrowRightIcon,
    ArrowLeftIcon,
    InboxIcon,
    FaqIcon,
    InventarisIcon,
    ShoppingCartIcon,
} as const;

export type IconName = keyof typeof icons;
