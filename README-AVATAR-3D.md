# PawCare Avatar 3D (patch)

Only pet editor, pet list, avatar assets and pet validation are changed. No schema, layout, booking, payment, OAuth, or deployment configuration is replaced.

The character is a stylized procedural Three.js mesh with articulated parent/child groups, not a Blender/GLB skinned rig. Clothing has real volume: a torso shell, arm-attached sleeves and collar; accessories are head/neck attached. There is no cloth physics, skin weighting or breed-specific mesh. Sleep and eating are simplified stylized poses. Dog uses a different ear shape on the shared body. Existing JSON values remain supported; hoodie and pajamas are new options. Existing 2D fallback does not render clothing; the profile list opens one 3D preview on demand.

## Installation
Extract the patch at project root. For a self-hosted engine (recommended), download the pinned Three.js module before building:

```sh
curl -fL https://cdn.jsdelivr.net/npm/three@0.160.1/build/three.module.js -o public/js/avatar/three.module.js
curl -fL https://cdn.jsdelivr.net/npm/three@0.160.1/LICENSE -o public/js/avatar/THREE-LICENSE.txt
```

The archive does not include the Three.js library (network unavailable when creating the patch). Without local module, the editor attempts a pinned CDN import. If both fail or WebGL is unavailable, existing 2D color preview remains and form submission is independent of rendering. No server API or paid service is required.

Rebuild Docker app, clear/cache views, lint every compiled Blade file, test authenticated pet creation/edit and all clothing/animation combinations. Test mobile rotation, zoom, fallback and stored config after reload. Check that local JS modules respond with a JavaScript MIME type in production. Commit only patch files and downloaded library/license. No migration required if existing pets.avatar_config is present.

## Verification scope
PHP lint of PetController and Node syntax check of the module passed. No Laravel vendor directory or live WebGL browser test was available during patch creation. No claim of production readiness.
