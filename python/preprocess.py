import re
from Sastrawi.Stemmer.StemmerFactory import StemmerFactory
from Sastrawi.StopWordRemover.StopWordRemoverFactory import StopWordRemoverFactory

_stemmer = StemmerFactory().create_stemmer()
_stopword = StopWordRemoverFactory().create_stop_word_remover()

def clean(text):
    t = text.lower()                              
    t = re.sub(r"http\S+|@\w+|[^a-z\s]", " ", t)
    t = re.sub(r"\s+", " ", t).strip()
    t = _stopword.remove(t)
    return _stemmer.stem(t)
