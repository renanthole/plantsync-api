import io

import face_recognition
import numpy as np
from PIL import Image

from .exceptions import MultipleFacesDetectedException, NoFaceDetectedException

MATCH_THRESHOLD = 0.6  # euclidean distance — face_recognition default


def load_image_from_bytes(data: bytes) -> np.ndarray:
    """Convert JPEG/PNG bytes to an RGB numpy array."""
    img = Image.open(io.BytesIO(data)).convert("RGB")
    return np.array(img)


def extract_embedding(image_bytes: bytes) -> list[float]:
    """Detect exactly one face and return its 128-float embedding."""
    img = load_image_from_bytes(image_bytes)
    locations = face_recognition.face_locations(img, model="hog")

    if len(locations) == 0:
        raise NoFaceDetectedException()
    if len(locations) > 1:
        raise MultipleFacesDetectedException()

    encodings = face_recognition.face_encodings(img, known_face_locations=locations)
    return encodings[0].tolist()


def compare_embeddings(
    stored: list[float], captured: list[float]
) -> tuple[float, bool]:
    """
    Compare two embeddings using euclidean distance.
    Returns (similarity_0_to_1, is_match).
    similarity = max(0, 1 - distance)
    """
    stored_arr = np.array(stored)
    captured_arr = np.array(captured)

    distance = float(np.linalg.norm(stored_arr - captured_arr))
    similarity = float(max(0.0, 1.0 - distance))
    is_match = distance <= MATCH_THRESHOLD

    return round(similarity, 4), is_match
