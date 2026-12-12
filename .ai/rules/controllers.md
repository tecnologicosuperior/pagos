---
paths:
  - 'app/Http/Controllers/**'
---

# Controllers

## Controladores finos: solo vista o PDF
Los controladores son clases multi-método que solo resuelven la vista (`return view('area.pagina')`) o generan un PDF con `Pdf::loadView('vista', compact('modelo'))`. La lógica va en el componente Livewire de la vista exceptuando casos particulares donde desde el controlador se realicen comprobaciones previas a cargar la página, de autorizaciones referentes a los permisos del usuario. Recibe los modelos por binding implícito tipado y pasa los datos con `compact()`.