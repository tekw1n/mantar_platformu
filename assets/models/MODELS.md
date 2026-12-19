# Hand-made 3D models

A model replaces the procedural one for a species only when **all** of this is true. Otherwise the page keeps the
procedural model.

1. `assets/models/<slug>.glb` exists (slug: `amanita-muscaria`), at most 8 MB, textures embedded.
2. Nodes are named `part:<id>` (`pileus`, `lamellae`, `pores`, `false_gills`, `stipe`, `annulus`, `volva`, `alveoli`,
   `peridium`, `gleba`). Meshes without such a name cannot be selected.
3. `manifest.json` has an entry for the slug:

```json
{
  "amanita-muscaria": {
    "license": "CC-BY-4.0",
    "author": "Name as the source asks to be credited",
    "source": "https://page-of-the-model",
    "verified_by": "Mycologist who checked that the model shows this species",
    "date": "2026-01-31",
    "sha256": "output of: sha256sum amanita-muscaria.glb"
  }
}
```

`author` and `verified_by` are **published**: they appear on the species page and in the web-readable manifest. Tell the
person before adding their name.

Allowed licences: `CC0-1.0`, `CC-BY-4.0`. Never add a model whose licence or species has not been checked.

Compress before adding (developer machine only, nothing is installed into the project):
`tools/glb_optimize.sh input.glb assets/models/<slug>.glb`. Then run `php tests/run_tests.php`.
