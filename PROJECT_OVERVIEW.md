# 🚀 Nodes System - Complete Project Documentation

## 📋 Project Overview

**Nodes System** is a dynamic, schema-driven data management platform that combines a modern **Angular 19 frontend** with an enterprise-grade **PHP OOP backend**. The system enables users to create custom data structures (collections) and manage related data with automatic relationship hydration and bidirectional synchronization.

---

## 🎯 Core Concept

### **Collection-Driven Architecture**
Everything in the system revolves around **Collections** - dynamic schemas that define:
- **Data structure** (fields, types, validation)
- **Relationships** between different data types
- **UI generation** (forms, tables, validation)
- **Storage patterns** (JSON-based flexible storage)

### **Key Innovation: Hydrated Relationships**
- **Raw Storage**: Relationships stored as IDs (`director_id: "14"`)
- **Hydrated Display**: System auto-populates resolved data (`__director_id: {name: "John Doe"}`)
- **Bidirectional Sync**: Reverse relationships maintained automatically

---

## 🏗️ System Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    FRONTEND (Angular 19)                    │
├─────────────────────────────────────────────────────────────┤
│  📱 Components                   🔧 Services                │
│  ├── App Shell (Layout)         ├── NodeService (API)      │
│  ├── Sidebar (Navigation)       ├── TableConfiguration     │
│  ├── Main Panel (Data Mgmt)     └── Relationship Mgmt      │
│  ├── Collection Table (Display) 📊 Models                  │
│  ├── Dynamic Form (CRUD)        ├── INode<T> (Generic)     │
│  ├── View Controls (Search)     ├── ICollection (Schema)   │
│  └── Multi-Select (Relations)   └── IHydratedNode (Display)│
└─────────────────────────────────────────────────────────────┘
                             │ REST API
                             ▼
┌─────────────────────────────────────────────────────────────┐
│                     BACKEND (PHP OOP)                      │
├─────────────────────────────────────────────────────────────┤
│  🎯 High-Level Services          🗄️ Data Layer             │
│  ├── NodeSaver (Orchestrator)   ├── NodeRepository (CRUD)  │
│  ├── ValidationService          ├── Database (PDO)         │
│  └── AuditService               └── MySQL (JSON columns)   │
│  🔗 Relationship Services       📋 API Endpoints           │
│  ├── RelationshipResolver       ├── /add-node.php          │
│  ├── ReverseRelationshipSync    ├── /get-nodes.php         │
│  └── CollectionResolver         └── /get-collection-opts   │
└─────────────────────────────────────────────────────────────┘
```

---

## 🎨 UI Design System

### **Icon Strategy (Lucide Angular)**
The system uses **semantic, type-aware icons** throughout:

#### **Navigation & Structure**
- 🏠 `Home` - Overview/Dashboard navigation
- 📁 `Folder` - Collection containers
- ➡️ `ChevronRight` - Breadcrumb separators
- ➕ `Plus` - Add new items/records

#### **Data Type Icons** (Collection Table)
- 📅 `Calendar` - Date/DateTime fields
- 🕒 `Clock` - Time fields  
- 📝 `Type` - Text/Textarea fields
- 🔢 `Hash` - Number/ID fields
- ☑️ `CheckSquare` - Checkbox fields
- 📧 `Mail` - Email fields
- 📞 `Phone` - Phone fields
- 🔗 `Link` - URL fields
- 🖼️ `Image` - Image fields
- 📍 `MapPin` - Address fields
- 🎨 `Palette` - Color fields
- 👤 `User` - User reference fields
- 🏷️ `Tag` - Select/Tags fields
- 📄 `FileText` - JSON fields

#### **Action Icons**
- ✏️ `Edit` - Edit/Modify actions
- 🗑️ `Trash2` - Delete actions
- 🔍 `Search` - Search functionality
- ✅ `Check` - Confirmation/Success states
- ❌ `X` - Cancel/Error states
- 🔄 `RotateCw` - Loading/Processing states

### **Color Palette**
- **Primary Blue**: `bg-blue-600`, `text-blue-700` - Main actions, links
- **Success Green**: `bg-green-100`, `text-green-800` - Success states, confirmations
- **Warning Orange**: `bg-orange-100`, `text-orange-800` - Warnings, attention
- **Error Red**: `bg-red-600`, `text-red-700` - Errors, delete actions
- **Neutral Gray**: Various shades for backgrounds, borders, text

---

## 🔄 Data Flow Architecture

### **1. Collection Creation Flow**
```typescript
User clicks "New Collection" 
  → Sidebar opens modal form
  → User defines schema (fields, groups, relationships)
  → Form validates and saves via NodeService
  → Backend creates collection with type safety
  → UI refreshes with new collection in sidebar
```

### **2. Data Management Flow**
```typescript
User navigates to /collection/:id
  → Main Panel loads collection schema
  → System fetches collection data with hydrated relationships
  → Collection Table renders with type-aware columns
  → User can add/edit/delete records via Dynamic Form
  → All changes sync bidirectionally across relationships
```

### **3. Relationship Hydration Process**
```php
// Backend automatically transforms:
Raw Storage:     { "director_id": "14" }
                        ↓
Hydrated Output: { 
  "director_id": "14",
  "__director_id": { "id": 14, "name": "John Doe", "email": "john@example.com" }
}
```

---

## 🎯 Core Interfaces & Types

### **Frontend TypeScript Types**
```typescript
// Generic node container
interface INode<T = any> {
  id?: number;
  type: string;
  data: T;
  parent_id?: number | null;
  created_at?: string;
  updated_at?: string;
}

// Collection schema definition
interface ICollection {
  type: 'collection';
  name: string;           // "Companies"
  targetType: string;     // "company" 
  groups: IGroup[];       // Field organization
  fields: IField[];       // Field definitions
}

// Enhanced node with relationship data
interface IHydratedNode extends INode {
  data: {
    [key: string]: any;
    [hydratedKey: `__${string}`]: any;  // Auto-populated relationships
  };
}

// Field definition with relationship support
interface IField {
  key: string;            // "director_id"
  label: string;          // "Director"
  type: 'text' | 'select' | 'number' | 'date' | 'checkbox' | 'json';
  required?: boolean;
  
  // Relationship configuration
  source?: 'static' | 'collection';
  sourceCollectionId?: number;
  labelField?: string;    // "name"
  reverseField?: string;  // "companies" 
  multiple?: boolean;     // Array relationships
}
```

### **Backend PHP Structure**
```php
// Node storage in MySQL JSON column
{
  "id": 1,
  "type": "company",
  "data": {
    "name": "ABC Corp",
    "director_id": "14",              // Raw relationship storage
    "__director_id": {                // Auto-hydrated display data
      "id": 14,
      "name": "John Doe",
      "email": "john@example.com"
    }
  }
}
```

---

## 🚀 Key Features

### **✨ Dynamic Schema Creation**
- **Runtime collection definition** - Create data structures without database migrations
- **Field type variety** - Text, numbers, dates, relationships, JSON objects
- **Group organization** - Logical field grouping for complex forms
- **Validation rules** - Required fields, type checking, relationship integrity

### **🔗 Intelligent Relationship Management**
- **Automatic hydration** - Related data populated transparently
- **Bidirectional sync** - Reverse relationships maintained automatically  
- **Multiple cardinalities** - One-to-one and one-to-many relationships
- **Performance optimized** - Cached schemas and efficient queries

### **📊 Advanced Data Display**
- **Schema-driven tables** - Columns generated from collection definitions
- **Type-aware rendering** - Appropriate formatting and icons for each data type
- **Relationship visualization** - Shows human-readable related data
- **Responsive design** - Works on mobile and desktop

### **🎯 Type Safety Throughout**
- **Generic interfaces** - Full TypeScript support with `INode<ICollection>`
- **Compile-time validation** - Catch errors before runtime
- **IntelliSense support** - Rich autocomplete and documentation
- **Refactoring safety** - Changes propagate correctly across codebase

### **⚡ Enterprise Performance**
- **Multi-level caching** - Static and instance-level caching in PHP
- **Batch operations** - Efficient bulk data processing
- **Transaction safety** - All operations atomic with rollback capability
- **Query optimization** - Minimal database impact with proper indexing

### **🛡️ Security & Reliability**
- **Prepared statements** - SQL injection prevention
- **Input validation** - Comprehensive data sanitization
- **Error handling** - Graceful failure with user-friendly messages
- **Audit trails** - Complete change tracking and logging

---

## 🎯 Real-World Example

### **Company-Director Management System**

**1. Create Director Collection**:
```json
{
  "name": "Directors",
  "targetType": "director", 
  "fields": [
    {"key": "name", "label": "Full Name", "type": "text", "required": true},
    {"key": "email", "label": "Email", "type": "text"},
    {"key": "companies", "label": "Companies", "type": "select", 
     "source": "collection", "sourceCollectionId": 2, "multiple": true}
  ]
}
```

**2. Create Company Collection**:
```json
{
  "name": "Companies", 
  "targetType": "company",
  "fields": [
    {"key": "name", "label": "Company Name", "type": "text", "required": true},
    {"key": "director_id", "label": "Director", "type": "select",
     "source": "collection", "sourceCollectionId": 1, "labelField": "name",
     "reverseField": "companies"}
  ]
}
```

**3. Create Company Record**:
```json
// User creates: ABC Corp with Director: John Doe
{
  "type": "company",
  "data": {
    "name": "ABC Corp",
    "director_id": "14"
  }
}

// System automatically:
// 1. Validates director_id exists
// 2. Hydrates director data for display
// 3. Updates John Doe's companies array
// 4. Logs operation for audit
```

**4. Frontend Display**:
- **Table shows**: "ABC Corp" | "John Doe" (hydrated from director_id)
- **Form shows**: Company Name field + Director dropdown populated from Directors collection
- **Editing**: Changing director automatically updates both records bidirectionally

---

## 🔧 Development Quick Start

### **Frontend Development**
```bash
# Install dependencies
npm install

# Start development server
ng serve

# Generate new component
ng generate component components/my-component --standalone
```

### **Backend Development**
```bash
# Start containers
docker-compose up -d

# Access API
http://localhost:8080/api-nodes/node/

# Database access
http://localhost:8081 (phpMyAdmin)
```

### **Creating New Collection**
1. **Navigate** to application sidebar
2. **Click** "+ New" in Collections section  
3. **Define** collection name and fields
4. **Configure** relationships to other collections
5. **Save** - Schema automatically available for data entry

### **Adding Relationship Field**
```typescript
// In collection form
{
  key: "manager_id",
  label: "Manager", 
  type: "select",
  source: "collection",
  sourceCollectionId: 3,    // Employee collection
  labelField: "name",       // Show employee name
  reverseField: "reports"   // Update employee's reports array
}
```

---

## 📚 Documentation References

- **[Frontend Architecture](FRONTEND_ARCHITECTURE.md)** - Complete Angular component and service documentation
- **[Backend Architecture](api/BACKEND_ARCHITECTURE.md)** - PHP OOP services and API documentation
- **[Schema Definitions](src/models/schema.ts)** - TypeScript interface definitions
- **[API Endpoints](api/api-nodes/)** - REST API reference

---

## 🎉 Why This Architecture Excels

### **🎨 Developer Experience**
- **Type Safety**: Catch errors at compile time
- **Code Generation**: UI automatically generated from schemas
- **Consistent Patterns**: Same patterns used throughout
- **Rich Tooling**: Full IntelliSense and debugging support

### **🚀 Business Value**
- **Rapid Development**: New data types created in minutes
- **Flexible Schema**: Adapt to changing requirements easily
- **Data Integrity**: Relationships maintained automatically
- **User Friendly**: Intuitive interface for non-technical users

### **⚡ Technical Excellence**
- **Scalable**: Handles complex data relationships efficiently
- **Maintainable**: Clean separation of concerns
- **Performant**: Optimized caching and batch operations
- **Reliable**: Transaction safety and comprehensive error handling

This system demonstrates **enterprise-grade software architecture** that balances flexibility, performance, and maintainability while providing an exceptional user experience! 🎉
