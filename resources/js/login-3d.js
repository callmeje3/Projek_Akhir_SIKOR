import * as THREE from 'three';

const PARTICLE_COUNT = 90;
const LINK_DISTANCE = 2.6;
const MAX_LINKS = 140;
const PARTICLE_COLORS = [0x2563eb, 0x4f46e5, 0x0ea5e9];

/**
 * Inisialisasi background 3D halaman login.
 *
 * @param {HTMLCanvasElement} canvas
 * @returns {(() => void) | null} fungsi cleanup, atau null jika WebGL gagal
 */
export function initLoginScene(canvas) {
    if (!(canvas instanceof HTMLCanvasElement)) {
        return null;
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    let renderer;

    try {
        renderer = new THREE.WebGLRenderer({
            canvas,
            alpha: true,
            antialias: true,
            powerPreference: 'low-power',
        });
    } catch {
        canvas.classList.add('hidden');

        return null;
    }

    renderer.setClearColor(0x000000, 0);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(60, 1, 0.1, 100);
    camera.position.set(0, 0, 12);

    const group = new THREE.Group();
    scene.add(group);

    const positions = new Float32Array(PARTICLE_COUNT * 3);
    const colors = new Float32Array(PARTICLE_COUNT * 3);
    const color = new THREE.Color();

    for (let index = 0; index < PARTICLE_COUNT; index += 1) {
        const offset = index * 3;

        positions[offset] = THREE.MathUtils.randFloatSpread(18);
        positions[offset + 1] = THREE.MathUtils.randFloatSpread(12);
        positions[offset + 2] = THREE.MathUtils.randFloatSpread(10);

        color.setHex(PARTICLE_COLORS[index % PARTICLE_COLORS.length]);
        colors[offset] = color.r;
        colors[offset + 1] = color.g;
        colors[offset + 2] = color.b;
    }

    const particleGeometry = new THREE.BufferGeometry();
    particleGeometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    particleGeometry.setAttribute('color', new THREE.BufferAttribute(colors, 3));

    const particles = new THREE.Points(
        particleGeometry,
        new THREE.PointsMaterial({
            size: 0.075,
            vertexColors: true,
            transparent: true,
            opacity: 0.65,
            depthWrite: false,
            sizeAttenuation: true,
        }),
    );

    group.add(particles);

    const linePositions = [];
    let linkCount = 0;

    for (let a = 0; a < PARTICLE_COUNT && linkCount < MAX_LINKS; a += 1) {
        for (let b = a + 1; b < PARTICLE_COUNT && linkCount < MAX_LINKS; b += 1) {
            const dx = positions[a * 3] - positions[b * 3];
            const dy = positions[a * 3 + 1] - positions[b * 3 + 1];
            const dz = positions[a * 3 + 2] - positions[b * 3 + 2];

            if (dx * dx + dy * dy + dz * dz <= LINK_DISTANCE * LINK_DISTANCE) {
                linePositions.push(
                    positions[a * 3],
                    positions[a * 3 + 1],
                    positions[a * 3 + 2],
                    positions[b * 3],
                    positions[b * 3 + 1],
                    positions[b * 3 + 2],
                );

                linkCount += 1;
            }
        }
    }

    const lineGeometry = new THREE.BufferGeometry();
    lineGeometry.setAttribute('position', new THREE.Float32BufferAttribute(linePositions, 3));

    const lines = new THREE.LineSegments(
        lineGeometry,
        new THREE.LineBasicMaterial({
            color: 0x3b82f6,
            transparent: true,
            opacity: 0.18,
            depthWrite: false,
        }),
    );

    group.add(lines);

    const pointer = new THREE.Vector2(0, 0);
    const smoothedPointer = new THREE.Vector2(0, 0);
    const clock = new THREE.Clock();

    let frame = null;

    const resize = () => {
        const width = window.innerWidth;
        const height = window.innerHeight;

        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        renderer.setSize(width, height, false);
    };

    const render = () => {
        const delta = Math.min(clock.getDelta(), 0.05);

        smoothedPointer.lerp(pointer, 0.045);

        group.rotation.y += delta * 0.06;
        group.rotation.x = smoothedPointer.y * 0.12;
        group.rotation.z = smoothedPointer.x * 0.05;

        camera.position.x = smoothedPointer.x * 0.6;
        camera.position.y = -smoothedPointer.y * 0.4;
        camera.lookAt(0, 0, 0);

        renderer.render(scene, camera);
    };

    const animate = () => {
        render();
        frame = window.requestAnimationFrame(animate);
    };

    const start = () => {
        if (frame !== null) {
            return;
        }

        clock.start();

        if (reducedMotion.matches) {
            render();

            return;
        }

        frame = window.requestAnimationFrame(animate);
    };

    const stop = () => {
        if (frame !== null) {
            window.cancelAnimationFrame(frame);
            frame = null;
        }
    };

    const onPointerMove = (event) => {
        if (reducedMotion.matches) {
            return;
        }

        pointer.x = (event.clientX / window.innerWidth) * 2 - 1;
        pointer.y = (event.clientY / window.innerHeight) * 2 - 1;
    };

    const onVisibilityChange = () => {
        if (document.hidden) {
            stop();
        } else {
            start();
        }
    };

    const onReducedMotionChange = () => {
        stop();
        start();
    };

    const onContextLost = (event) => {
        event.preventDefault();
        stop();
        canvas.classList.add('hidden');
    };

    resize();
    start();

    window.addEventListener('resize', resize);
    window.addEventListener('pointermove', onPointerMove, { passive: true });
    document.addEventListener('visibilitychange', onVisibilityChange);
    reducedMotion.addEventListener('change', onReducedMotionChange);
    canvas.addEventListener('webglcontextlost', onContextLost);

    return () => {
        stop();

        window.removeEventListener('resize', resize);
        window.removeEventListener('pointermove', onPointerMove);
        document.removeEventListener('visibilitychange', onVisibilityChange);
        reducedMotion.removeEventListener('change', onReducedMotionChange);
        canvas.removeEventListener('webglcontextlost', onContextLost);

        particleGeometry.dispose();
        lineGeometry.dispose();
        particles.material.dispose();
        lines.material.dispose();
        renderer.dispose();
    };
}
