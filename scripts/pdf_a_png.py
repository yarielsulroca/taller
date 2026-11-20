#!/usr/bin/env python3
"""Rasteriza la primera página de un PDF a PNG (stdout = ruta, o --out)."""

from __future__ import annotations

import argparse
import os
import sys
import tempfile


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("pdf")
    parser.add_argument("--out", default="")
    parser.add_argument("--scale", type=float, default=2.0)
    args = parser.parse_args()

    try:
        import pypdfium2 as pdfium
    except ImportError:
        print("pypdfium2 no instalado", file=sys.stderr)
        return 2

    if not os.path.isfile(args.pdf):
        print("PDF inexistente", file=sys.stderr)
        return 1

    doc = pdfium.PdfDocument(args.pdf)
    if len(doc) < 1:
        print("PDF vacío", file=sys.stderr)
        return 1

    page = doc[0]
    imagen = page.render(scale=args.scale).to_pil()
    destino = args.out or os.path.join(
        tempfile.gettempdir(),
        f"taller_pdf_{os.getpid()}.png",
    )
    imagen.save(destino, format="PNG")
    print(destino)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
