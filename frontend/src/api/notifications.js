import { appelerApi } from "./client";

// { notifications: [...], non_lues: 3 }
export function listerNotifications() {
  return appelerApi("/api/notifications");
}

export function marquerNotificationsLues() {
  return appelerApi("/api/notifications/lues", { method: "POST" });
}