from pydantic import BaseModel


class EmbedResponse(BaseModel):
    embedding: list[float]
    face_count: int


class CompareResponse(BaseModel):
    similarity: float
    is_match: bool
