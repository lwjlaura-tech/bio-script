import os
import sys
import joblib
import pandas as pd


def main():
    if len(sys.argv) < 6:
        print("0")
        return

    ruta_modelo = os.path.join(os.path.dirname(__file__), 'modelo_bioscript.joblib')
    if not os.path.exists(ruta_modelo):
        print("0")
        return

    modelo = joblib.load(ruta_modelo)
    entrada = pd.DataFrame([{
        'temperatura': float(sys.argv[1]),
        'nutrientes': float(sys.argv[2]),
        'dosis': float(sys.argv[3]),
        'poblacion_actual': float(sys.argv[4]),
        'capacidad': float(sys.argv[5])
    }])

    pred = max(0.0, float(modelo.predict(entrada)[0]))
    print(f"{pred:.2f}")


if __name__ == '__main__':
    main()