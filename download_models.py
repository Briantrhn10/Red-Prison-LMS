import os
import urllib.request

models_dir = 'assets/models'
img_dir = 'assets/img'

os.makedirs(models_dir, exist_ok=True)
os.makedirs(img_dir, exist_ok=True)

base_url = "https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights/"

files = [
    "ssd_mobilenetv1_model-weights_manifest.json",
    "ssd_mobilenetv1_model-shard1",
    "ssd_mobilenetv1_model-shard2",
    "face_landmark_68_model-weights_manifest.json",
    "face_landmark_68_model-shard1",
    "face_recognition_model-weights_manifest.json",
    "face_recognition_model-shard1",
    "face_recognition_model-shard2"
]

for file in files:
    url = base_url + file
    dest = os.path.join(models_dir, file)
    if not os.path.exists(dest):
        print(f"Downloading {file}...")
        try:
            urllib.request.urlretrieve(url, dest)
            print(f"Successfully downloaded {file}")
        except Exception as e:
            print(f"Error downloading {file}: {e}")
    else:
        print(f"{file} already exists, skipping.")

print("All downloads completed.")
