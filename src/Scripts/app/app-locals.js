import { get } from "@/utils/get";

let appLocals = null;

export function getAppLocals() {
  if (appLocals) return appLocals;

  const element = document.getElementById("app-locals");

  if (!element) {
    console.warn("App locals element not found.");
    return {};
  }

  try {
    appLocals = JSON.parse(element.textContent);
    return appLocals;
  } catch (error) {
    console.error("Failed to parse app locals:", error);
    return {};
  }
}

export function getAppLocal(key, defaultValue = null) {
  return get(getAppLocals(), key, defaultValue);
}