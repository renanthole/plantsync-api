import json
import os

from fastapi import Depends, FastAPI, File, Form, HTTPException, Security, UploadFile
from fastapi.security.api_key import APIKeyHeader

from .detector import compare_embeddings, extract_embedding
from .exceptions import MultipleFacesDetectedException, NoFaceDetectedException
from .models import CompareResponse, EmbedResponse

_API_KEY = os.environ.get("FACE_SERVICE_API_KEY")
if not _API_KEY:
    raise RuntimeError(
        "FACE_SERVICE_API_KEY environment variable is not set. "
        "Set it to a long random secret before starting the service."
    )

app = FastAPI(title="PlantSync Face Service", version="1.0.0")

MAX_FILE_SIZE = 8 * 1024 * 1024  # 8 MB

API_KEY_HEADER = APIKeyHeader(name="X-Face-Service-Key", auto_error=True)


async def verify_key(key: str = Security(API_KEY_HEADER)) -> None:
    if key != _API_KEY:
        raise HTTPException(status_code=403, detail="Forbidden")


@app.get("/health")
def health() -> dict:
    return {"status": "ok"}


@app.post("/embed", response_model=EmbedResponse, dependencies=[Depends(verify_key)])
async def embed(file: UploadFile = File(...)) -> EmbedResponse:
    data = await file.read()
    if len(data) > MAX_FILE_SIZE:
        raise HTTPException(status_code=413, detail="File too large")

    try:
        embedding = extract_embedding(data)
    except NoFaceDetectedException:
        raise HTTPException(status_code=422, detail="no_face_detected")
    except MultipleFacesDetectedException:
        raise HTTPException(status_code=422, detail="multiple_faces_detected")

    return EmbedResponse(embedding=embedding, face_count=1)


@app.post(
    "/compare", response_model=CompareResponse, dependencies=[Depends(verify_key)]
)
async def compare(
    file: UploadFile = File(...),
    embedding: str = Form(...),
) -> CompareResponse:
    data = await file.read()
    if len(data) > MAX_FILE_SIZE:
        raise HTTPException(status_code=413, detail="File too large")

    try:
        stored = json.loads(embedding)
        if not isinstance(stored, list) or len(stored) != 128:
            raise HTTPException(status_code=422, detail="invalid_embedding_format")

        captured = extract_embedding(data)
    except NoFaceDetectedException:
        raise HTTPException(status_code=422, detail="no_face_detected")
    except MultipleFacesDetectedException:
        raise HTTPException(status_code=422, detail="multiple_faces_detected")

    similarity, is_match = compare_embeddings(stored, captured)
    return CompareResponse(similarity=similarity, is_match=is_match)
