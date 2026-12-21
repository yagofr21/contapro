import { ref } from 'vue';

export const confirmationMessage = ref('');
let resolveDecision: ((accepted: boolean) => void) | undefined;

export function decide(accepted: boolean) {
    confirmationMessage.value = '';
    resolveDecision?.(accepted);
    resolveDecision = undefined;
}

export function confirmRemoval(message: string): Promise<boolean> {
    if (resolveDecision) return Promise.resolve(false);
    confirmationMessage.value = message;
    return new Promise(resolve => { resolveDecision = resolve; });
}
