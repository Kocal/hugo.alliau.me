export function applyReducedMotion(defaults, prefersReducedMotion) {
    if (prefersReducedMotion) {
        defaults.animation.duration = 0;
        defaults.transitions.active.animation.duration = 0;
    }
}
