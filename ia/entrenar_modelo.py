import os
import joblib
import numpy as np
import pandas as pd
from sklearn.ensemble import RandomForestRegressor
from sklearn.model_selection import train_test_split
from sklearn.metrics import mean_squared_error, r2_score


def generar_dataset_calibrado(n_muestras=15000, semilla=42):
    rng = np.random.default_rng(semilla)
    temperatura = rng.uniform(4.0, 55.0, n_muestras)
    nutrientes = rng.uniform(5.0, 200.0, n_muestras)
    dosis = rng.choice(
        [0.0, 0.0, 0.0, 10.0, 25.0, 40.0, 60.0, 80.0, 95.0],
        size=n_muestras
    )
    capacidad_base = rng.uniform(1000.0, 15000.0, n_muestras)
    capacidad_efectiva = np.maximum(100.0, capacidad_base * (nutrientes / 100.0))
    poblacion_actual = rng.uniform(10.0, capacidad_efectiva * 1.1, n_muestras)

    psi_max = 0.42 * np.exp(-((temperatura - 37.0) / 11.5) ** 2)
    psi_min = -0.65
    z_mic = 22.0
    kappa = 1.8

    tasa_neta = np.where(
        dosis > 0,
        psi_max - ((psi_max - psi_min) * ((dosis / z_mic) ** kappa))
        / (((dosis / z_mic) ** kappa) - (psi_min / np.maximum(psi_max, 1e-4))),
        psi_max
    )

    factor_logistico = np.where(
        tasa_neta > 0,
        np.maximum(0.0, 1.0 - (poblacion_actual / capacidad_efectiva)),
        1.0
    )

    delta = tasa_neta * poblacion_actual * factor_logistico
    ruido = rng.normal(0.0, np.maximum(1.0, poblacion_actual * 0.015), n_muestras)
    poblacion_siguiente = np.clip(poblacion_actual + delta + ruido, 0.0, capacidad_efectiva)

    return pd.DataFrame({
        'temperatura': temperatura,
        'nutrientes': nutrientes,
        'dosis': dosis,
        'poblacion_actual': poblacion_actual,
        'capacidad': capacidad_base,
        'poblacion_siguiente': poblacion_siguiente
    })


def entrenar():
    os.makedirs('ia', exist_ok=True)
    ruta_csv = os.path.join('ia', 'datos_laboratorio.csv')

    if os.path.exists(ruta_csv):
        df = pd.read_csv(ruta_csv)
    else:
        df = generar_dataset_calibrado()
        df.to_csv(ruta_csv, index=False)

    columnas_x = ['temperatura', 'nutrientes', 'dosis', 'poblacion_actual', 'capacidad']
    X = df[columnas_x]
    y = df['poblacion_siguiente']

    X_train, X_test, y_train, y_test = train_test_split(
        X, y, test_size=0.2, random_state=42
    )

    modelo = RandomForestRegressor(
        n_estimators=120,
        max_depth=16,
        random_state=42,
        n_jobs=-1
    )
    modelo.fit(X_train, y_train)

    predicciones = modelo.predict(X_test)
    rmse = np.sqrt(mean_squared_error(y_test, predicciones))
    r2 = r2_score(y_test, predicciones)

    ruta_modelo = os.path.join('ia', 'modelo_bioscript.joblib')
    joblib.dump(modelo, ruta_modelo)

    print(f"Modelo guardado en: {ruta_modelo}")
    print(f"RMSE en prueba: {rmse:.2f} celulas")
    print(f"R2 Score: {r2:.4f}")


if __name__ == '__main__':
    entrenar()