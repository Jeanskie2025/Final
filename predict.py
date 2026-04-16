import pandas as pd
import mysql.connector
from xgboost import XGBRegressor
import sys

# 1. Connect sa DB mo
db = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",
    database="cravecast_db"
)

# 2. Fetch Past Sales Data (Feature 5: Data Cleaning included)
query = "SELECT quantity, temp_c, DAYOFWEEK(sale_date) as day_type FROM sales_data"
df = pd.read_sql(query, db)

# Simple Cleaning: Pagtanggal ng outliers (Extreme spikes)
df = df[df['quantity'] < df['quantity'].quantile(0.95)] 

# 3. Train the Model (XGBoost)
X = df[['temp_c', 'day_type']]
y = df['quantity']

model = XGBRegressor()
model.fit(X, y)

# 4. Predict for Today (Base sa current temp)
current_temp = float(sys.argv[1])
current_day = int(sys.argv[2]) # 1=Sun, 7=Sat

prediction = model.predict([[current_temp, current_day]])
print(round(prediction[0]))