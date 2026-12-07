import os
import joblib
import pandas as pd
from fastapi import FastAPI
from pydantic import BaseModel
import uvicorn


class EntradaPrediccion(BaseModel):
    temperatura: float
    nutrientes: float
    dosis: float
    poblacion_actual: float
    capacidad: float


app = FastAPI()
ruta_modelo = os.path.join(os.path.dirname(__file__), 'modelo_bioscript.joblib')
modelo = joblib.load(ruta_modelo) if os.path.exists(ruta_modelo) else None


@app.post('/predecir')
def predecir(datos: EntradaPrediccion):
    if modelo is None:
        return {'ok': False, 'poblacion_siguiente': datos.poblacion_actual}

    df = pd.DataFrame([{
        'temperatura': datos.temperatura,
        'nutrientes': datos.nutrientes,
        'dosis': datos.dosis,
        'poblacion_actual': datos.poblacion_actual,
        'capacidad': datos.capacidad
    }])
    pred = max(0.0, float(modelo.predict(df)[0]))
    return {'ok': True, 'poblacion_siguiente': round(pred, 2)}


if __name__ == '__main__':
    uvicorn.run(app, host='127.0.0.1', port=5000, log_level='warning')