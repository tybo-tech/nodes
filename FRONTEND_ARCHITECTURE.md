# 🚀 Angular Frontend Architecture Documentation

## 📋 Project Overview

**Nodes System** is a dynamic, schema-driven data management application built with **Angular 19** and **TypeScript**. The frontend provides a complete CRUD interface for managing collections and their data with automatic relationship hydration and bidirectional sync.

---

## 🏗️ Core Architecture

### **Technology Stack**
- **Angular 19** - Modern standalone components
- **TypeScript** - Full type safety with generics
- **TailwindCSS** - Utility-first responsive design
- **Lucide Angular** - Consistent icon system
- **RxJS** - Reactive data flow

### **Project Structure**
```
src/
├── app/
│   ├── components/          # UI Components
│   │   ├── app-shell/       # Main layout container
│   │   ├── sidebar/         # Navigation and collection list
│   │   ├── main-panel/      # Primary data interface
│   │   ├── collection-*/    # Collection management
│   │   ├── dynamic-form/    # Schema-driven forms
│   │   └── multi-select/    # Relationship selectors
│   ├── services/            # Business logic
│   └── models/              # TypeScript interfaces
├── models/
│   └── schema.ts           # Core type definitions
└── services/
    ├── node.service.ts     # API communication
    └── table-configuration.service.ts  # Dynamic table generation
```

---

## 🎯 Core Interfaces & Type System

### **Base Node Interface**
```typescript
export interface INode<T = any> {
  id?: number;
  type: string;           // e.g., "company", "director", "collection"
  data: T;               // Strongly typed content
  parent_id?: number | null;
  created_at?: string;
  updated_at?: string;
}
```

### **Collection Schema Interface**
```typescript
export interface ICollection {
  type: 'collection';
  name: string;           // Display name
  targetType: string;     // Type of data this schema applies to
  groups: IGroup[];       // Field organization
  fields: IField[];       // Field definitions
}
```

### **Hydrated Node Interface**
```typescript
export interface IHydratedNode extends INode {
  data: {
    [key: string]: any;
    // Hydrated relationship fields (auto-populated by backend)
    [hydratedKey: `__${string}`]: any;
  };
}
```

### **Field Definition Interface**
```typescript
export interface IField {
  key: string;            // Field identifier
  label: string;          // Human-readable name
  type: 'text' | 'textarea' | 'number' | 'select' | 'checkbox' | 'date' | 'json';
  required?: boolean;
  
  // Relationship configuration
  source?: 'static' | 'collection';
  sourceCollectionId?: number;
  labelField?: string;    // Field to use as display label
  valueField?: string;    // Always 'id' for relationships
  reverseField?: string;  // Bidirectional relationship sync
  
  // UI organization
  groupId?: string;
  multiple?: boolean;     // For multi-select relationships
}
```

---

## 🧩 Component Architecture

### **1. 🏠 App Shell Component**
**Purpose**: Main layout container with sidebar navigation

**Features**:
- **Grid-based layout** (250px sidebar + flexible main)
- **Fixed positioning** for optimal UX
- **Router outlet** for dynamic content

**Template Structure**:
```html
<div class="grid grid-cols-[250px_auto] h-screen">
  <aside class="bg-gray-100">
    <app-sidebar></app-sidebar>
  </aside>
  <main class="overflow-y-auto">
    <router-outlet />
  </main>
</div>
```

### **2. 📂 Sidebar Component**
**Purpose**: Navigation and collection management

**Key Features**:
- **Dynamic collection listing** from database
- **Quick collection creation** with modal form
- **Navigation links** to demo pages
- **User profile section**

**Data Flow**:
```typescript
collections$ = this.nodeService.getNodesByType('collection');
```

**Icon Usage**:
- 🏠 `Home` - Overview navigation
- 📁 `Folder` - Collection items
- ✏️ `Edit` - Edit collection actions
- ➕ `Plus` - Add new collection
- 🔧 `Table` - Demo/test pages

### **3. 📊 Main Panel Component**
**Purpose**: Primary data management interface

**Responsibilities**:
- **Route-based data loading** (`/collection/:id`)
- **Collection schema management**
- **Data table orchestration**
- **Form modal coordination**

**Data Loading Flow**:
```typescript
// 1. Load collection schema
this.nodeService.getNodeById(collectionId) → INode<ICollection>

// 2. Load collection data using targetType  
this.nodeService.getNodesByType(targetType) → IHydratedNode[]

// 3. Load available views
this.nodeService.getNodesByType('view') → INode[]
```

**Subcomponent Coordination**:
```typescript
// Parent → Child (Inputs)
[collection]="currentCollection"      // Schema
[collectionData]="collectionData"     // Data
[views]="collectionViews"            // View options

// Child → Parent (Outputs)
(viewSelected)="onViewSelected($event)"
(addRecord)="onAddRecord()"
(editRow)="onEditRow($event)"
```

### **4. 🎛️ View Controls Component**
**Purpose**: Data manipulation and view selection

**Features**:
- **View selector dropdown** for different data perspectives
- **Real-time search** with instant filtering
- **Add record button** for new data creation
- **Responsive design** for mobile/desktop

**Icon Usage**:
- 🔍 `Search` - Search functionality
- ➕ `Plus` - Add new records

### **5. 📋 Collection Table Component**
**Purpose**: Dynamic data display with relationship rendering

**Type Safety**:
```typescript
@Input() collection: INode<ICollection> | null = null;  // Schema
@Input() collectionData: INode[] = [];                  // Data
```

**Key Features**:
- **Schema-driven column generation** from collection fields
- **Type-aware rendering** with appropriate icons
- **Hydrated relationship display** (shows related object data)
- **Responsive design** with horizontal scrolling
- **Row actions** (select, edit, delete)

**Column Type Icons**:
- 📅 `Calendar` - Date/DateTime fields
- 🔢 `Hash` - Number/ID fields  
- 📝 `Type` - Text/Textarea fields
- ☑️ `CheckSquare` - Checkbox fields
- 📧 `Mail` - Email fields
- 📞 `Phone` - Phone fields
- 🔗 `Link` - URL fields
- 🖼️ `Image` - Image fields
- 📍 `MapPin` - Address fields
- 🎨 `Palette` - Color fields
- 👤 `User` - User fields
- 🏷️ `Tag` - Select/Tags fields
- 📄 `FileText` - JSON fields
- 🕒 `Clock` - Time fields

**Smart Data Display**:
```typescript
// Automatic type detection and formatting
getDisplayValue(data: any, column: TableColumn): string {
  // Handles hydrated relationships, arrays, complex objects
  // Shows human-readable values from __ prefixed fields
}
```

### **6. 📝 Dynamic Form Component**
**Purpose**: Schema-driven form generation for CRUD operations

**Features**:
- **Automatic form building** from collection schema
- **Grouped field layout** based on collection groups
- **Relationship field support** with dynamic dropdowns
- **Real-time validation** based on field requirements
- **Modal overlay** for non-intrusive editing

**Form Generation**:
```typescript
buildForm() {
  // Create form groups for each field group
  collectionData.groups.forEach(group => {
    const groupFields = collectionData.fields.filter(f => f.groupId === group.id);
    const formGroup = this.createFormGroup(groupFields);
  });
}
```

**Relationship Handling**:
```typescript
// Load options for collection-based select fields
loadCollectionOptions(field: IField) {
  if (field.source === 'collection') {
    this.nodeService.getCollectionOptions(
      field.sourceCollectionId,
      field.labelField || 'name'
    );
  }
}
```

### **7. 🧭 Breadcrumb Component**
**Purpose**: Navigation context and hierarchy

**Icon Usage**:
- 🏠 `Home` - Home navigation
- ➡️ `ChevronRight` - Path separators

---

## 🔄 Data Flow & Relationship Management

### **Relationship Storage Pattern**

**One-to-One Relationships**:
```typescript
// Raw storage (what gets saved)
{
  "director_id": "14"              // Single ID reference
}

// Hydrated display (auto-populated by backend)
{
  "director_id": "14",
  "__director_id": {               // Resolved relationship data
    "id": 14,
    "name": "John Doe",
    "email": "john@example.com"
  }
}
```

**One-to-Many Relationships**:
```typescript
// Raw storage
{
  "employees": ["12", "15", "18"]  // Array of ID references
}

// Hydrated display
{
  "employees": ["12", "15", "18"],
  "__employees": [                 // Resolved relationship array
    {"id": 12, "name": "Alice Smith"},
    {"id": 15, "name": "Bob Jones"}, 
    {"id": 18, "name": "Carol Brown"}
  ]
}
```

### **Form Data Cleaning**
```typescript
// Before saving, remove hydrated fields
cleanDataForSave(node: Partial<INode>): Partial<INode> {
  // Removes all __ prefixed fields
  // Keeps only raw relationship IDs for storage
}
```

---

## 🛠️ Services Architecture

### **NodeService** - API Communication
```typescript
// Core CRUD operations returning hydrated data
getAllNodes(): Observable<INode[]>
getNodeById(id: number): Observable<IHydratedNode>
getNodesByType(type: string): Observable<IHydratedNode[]>
addNode(node: Partial<INode>): Observable<IHydratedNode>
updateNode(node: INode): Observable<IHydratedNode>
deleteNode(id: number): Observable<any>

// Relationship options for select fields
getCollectionOptions(collectionId: number, labelField: string): Observable<Option[]>
```

### **TableConfigurationService** - Dynamic Table Generation
```typescript
// Convert collection schema to table configuration
generateTableConfig(collection: INode<ICollection>): TableConfiguration

// Apply view-specific filters and column selection
applyViewConfig(config: TableConfiguration, view: INode): TableConfiguration

// Smart display value extraction
getDisplayValue(data: any, column: TableColumn): string
```

---

## 🎨 UI/UX Design System

### **Color Palette**
- **Primary**: Blue (`bg-blue-600`, `text-blue-700`)
- **Success**: Green (`bg-green-100`, `text-green-800`)
- **Warning**: Yellow (`bg-yellow-100`, `text-yellow-800`)
- **Error**: Red (`bg-red-600`, `text-red-700`)
- **Neutral**: Gray shades for backgrounds and text

### **Component States**
- **Loading**: Spinner icons with `animate-spin`
- **Active**: Highlighted backgrounds and borders
- **Hover**: Subtle color transitions
- **Disabled**: Muted colors and cursor changes

### **Responsive Design**
- **Mobile-first** approach with TailwindCSS
- **Grid layouts** that adapt to screen size
- **Horizontal scrolling** for data tables
- **Collapsible navigation** for smaller screens

---

## 🚀 Key Features & Capabilities

### **✨ Dynamic Schema Management**
- Create custom data structures on-the-fly
- Field types with validation and relationships
- Group-based organization for complex forms

### **🔗 Intelligent Relationship Handling**
- Automatic relationship hydration from backend
- Support for one-to-one and one-to-many relationships
- Bidirectional relationship sync

### **📊 Advanced Table System**
- Schema-driven column generation
- Type-specific rendering and icons
- Sortable and searchable columns
- Responsive design with horizontal scroll

### **🎯 Type Safety Throughout**
- Generic interfaces for strong typing
- Compile-time validation
- IntelliSense support for development

### **⚡ Performance Optimizations**
- Reactive data flow with RxJS
- Efficient change detection with trackBy functions
- Lazy loading of relationship options
- Memory leak prevention with subscription cleanup

---

## 🎯 Usage Examples

### **Creating a Company Collection**
```typescript
// 1. User creates collection schema
const collection: INode<ICollection> = {
  type: 'collection',
  data: {
    name: 'Companies',
    type: 'collection',
    targetType: 'company',
    fields: [
      { key: 'name', label: 'Company Name', type: 'text', required: true },
      { key: 'director_id', label: 'Director', type: 'select', 
        source: 'collection', sourceCollectionId: 4, labelField: 'name' }
    ],
    groups: [
      { id: 'basic', name: 'Basic Information', order: 1 }
    ]
  }
}

// 2. System automatically generates:
// - Form fields based on schema
// - Table columns with appropriate icons
// - Relationship dropdowns from Director collection
// - Validation rules from field requirements
```

### **Displaying Related Data**
```typescript
// Backend hydrates relationships automatically
const companyData = {
  id: 1,
  type: 'company',
  data: {
    name: 'ABC Corp',
    director_id: '14',           // Raw relationship ID
    __director_id: {             // Auto-hydrated display data
      id: 14,
      name: 'John Doe',
      title: 'CEO'
    }
  }
}

// Frontend displays human-readable value
// Table shows: "John Doe" instead of "14"
```

---

## 🔧 Development Guidelines

### **Component Creation**
- Use **standalone components** (Angular 19 pattern)
- Implement **OnChanges** for reactive input handling
- Include **trackBy functions** for performance
- Add **proper TypeScript typing** with generics

### **Service Integration**
- Return **Observables** for reactive data flow
- Handle **error cases** with try-catch blocks
- Use **async/await** for complex operations
- Implement **loading states** for user feedback

### **Styling Approach**
- Use **TailwindCSS utilities** for consistent design
- Follow **mobile-first** responsive patterns
- Implement **hover and focus** states for accessibility
- Use **consistent spacing** and typography scales

This documentation serves as the **complete reference** for the Angular frontend architecture, covering all patterns, components, and design decisions used in the Nodes system.
