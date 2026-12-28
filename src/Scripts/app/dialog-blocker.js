import { Dialog } from "bootstrap";
let activeRequests = 0;
const blockerDialog =  Dialog.getOrCreateInstance('#blockerDialog')
export function showBlocker() {
    activeRequests++;

    if (activeRequests === 1) {
        blockerDialog.show();
    }
}

export function hideBlocker() {

    activeRequests = Math.max(0, activeRequests - 1);

    if (activeRequests === 0) {
        blockerDialog.hide();
    }
}