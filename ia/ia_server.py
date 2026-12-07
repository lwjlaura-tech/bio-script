from pathlib import Path
from fastapi import FastAPI
from pydantic import BaseModel
import numpy as np

try:
    import joblib
except ImportError:
    joblib = None

app = FastAPI(title="BioScript IA Engine")

BASE_DIR = Path(__file__).resolve().parent
MODEL_PATH = BASE_DIR / "modelo_bioscript.joblib"
modelo = None

if MODEL_PATH.exists() and joblib is not None:
    try:
        modelo = joblib.load(MODEL_PATH)
    except Exception:
        modelo = None


class PrediccionRequest(BaseModel):
    temperatura: float = 37.0
    nutrientes: float = 100.0
    dosis: float = 0.0
    poblacion_actual: float = 100.0
    capacidad: float = 4000.0


@app.get("/")
def estado():
    return {
        "ok": True,
        "servicio": "BioScript IA Engine",
        "modelo_cargado": modelo is not None,
        "archivo_modelo": str(MODEL_PATH.name),
    }


@app.post("/predecir")
def predecir(req: PrediccionRequest):
    factor_nut = max(0.0, req.nutrientes / 100.0)
    cap_efectiva = max(10.0, req.capacidad * factor_nut)

    if modelo is not None and hasattr(modelo, "predict"):
        try:
            X = np.array([[
                float(req.temperatura),
                float(req.nutrientes),
                float(req.dosis),
                float(req.poblacion_actual),
                float(req.capacidad),
            ]], dtype=float)
            pred = float(modelo.predict(X)[0])
            siguiente = max(0.0, min(cap_efectiva, pred))
            return {
                "ok": True,
                "poblacion_siguiente": round(siguiente, 2),
                "fuente": "modelo_joblib",
            }
        except Exception:
            pass

    crecimiento = 0.34 * req.poblacion_actual * max(0.0, 1.0 - (req.poblacion_actual / cap_efectiva))
    muerte = (max(0.0, req.dosis) / 100.0) * 0.56 * req.poblacion_actual
    siguiente = max(0.0, min(cap_efectiva, req.poblacion_actual + crecimiento - muerte))
    return {
        "ok": True,
        "poblacion_siguiente": round(siguiente, 2),
        "fuente": "respaldo_matematico",
    }