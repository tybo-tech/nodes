// schema.ts

export interface INode<T = any> {
  id?: number;
  type: string; // e.g., "company", "director", "collection", "view"
  data: T; // actual content for this node (can be form data, schema, or view config)
  parent_id?: number | null;
  created_at?: string;
  updated_at?: string;
}

// Enhanced node interface with hydrated fields support
export interface IHydratedNode extends INode {
  data: {
    [key: string]: any;
    // Hydrated fields are auto-populated by backend and prefixed with __
    [hydratedKey: `__${string}`]: any;
  };
}

export interface IField {
  key: string; // e.g., "name", "registration_number"
  label: string; // Human-friendly name
  type: IFieldType;
  // Field input type
  required?: boolean;
  options?: string[]; // Static options for select-type
  placeholder?: string;
  defaultValue?: any;
  multiple?: boolean; // For multi-select, checkboxes, etc.
  groupId?: string; // ID of the group this field belongs to

  // Dynamic collection-based options for relationships
  source?: 'static' | 'collection'; // Source type for select options
  sourceCollectionId?: number; // ID of collection to load options from
  labelField?: string; // Field in source collection to use as label
  valueField?: string; // Always 'id' for collection-based options

  // Reverse relationship configuration
  reverseField?: string; // Field name in target collection for bidirectional sync
}

export type IFieldType =
  | 'text'
  | 'textarea'
  | 'number'
  | 'select'
  | 'checkbox'
  | 'id'  // for internal use, not user input
  | 'type' // e.g., "company", "director"
  | 'system' // system-generated fields
  | 'table'
  | 'date'
  | 'json';
export interface IGroup {
  id: string; // unique identifier
  name: string; // e.g., "Personal Details", "Contact Details"
  description?: string;
  order?: number; // for sorting groups
}

export interface ICollection {
  type: 'collection'; // fixed value to distinguish collection schema
  name: string; // e.g., "Company"
  targetType: string; // node type it applies to, e.g., "company"
  groups: IGroup[]; // available groups for this collection
  fields: IField[]; // all expected fields
}

export interface IRelationField {
  relation_type: string; // e.g., "has_director"
  targetType?: string; // e.g., "director"
  fields: string[]; // fields to pull from the related node
}

export interface IFilter {
  key: string;
  operator: '=' | '!=' | '>' | '<' | 'contains';
  value: any;
}

export interface ISort {
  key: string;
  order: 'asc' | 'desc';
}

export interface IView {
  type: 'view'; // fixed value
  name: string; // e.g., "Companies with Directors"
  collectionType: string; // e.g., "company"
  fields: string[]; // main fields to include
  relations?: IRelationField[]; // joins
  filters?: IFilter[]; // filters applied to base collection
  sort?: ISort; // optional sort rule
}

export interface IRelationship {
  id?: number;
  from_node_id: number;
  to_node_id: number;
  relation_type: string;
  created_at?: string;
}

export interface ITableField {
  key: string;
  label: string;
  type: 'table';
  columns: ITableColumn[]; // for inline subform table
  required?: boolean;
  placeholder?: string;
  helpText?: string;
}

export interface ITableColumn {
  key: string; // e.g., "company"
  label: string; // e.g., "Company Name"
  type: 'text' | 'number' | 'date' | 'select' | 'boolean' | 'json'; // field types
  required?: boolean;
  placeholder?: string;
  helpText?: string;
  options?: string[]; // for select type
}
