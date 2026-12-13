/**
 * WebGL 2 capability probe shared by the 3D scenes.
 *
 * three.js (r163 onward, incl. the 0.187 bundled here) creates WebGL 2
 * contexts only — there is no WebGL 1 fallback. Probing with a throwaway
 * canvas lets the pages degrade to their static fallbacks (hero gradient /
 * catalog list) on browsers or GPUs that cannot provide WebGL 2, e.g.
 * Firefox inside a VM without GPU passthrough.
 */
export function webgl2Supported() {
    try {
        return !!document.createElement('canvas').getContext('webgl2');
    } catch {
        return false;
    }
}